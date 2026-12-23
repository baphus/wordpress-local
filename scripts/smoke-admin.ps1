# HTTP smoke tests for the staff dashboard and public inquiry flow.
# Needs the local site running (scripts\start.ps1) and WP-CLI in tools\wp-cli.phar.
# Creates temporary records through the real forms, checks redirects/messages, then removes them.
# ASCII-only on purpose so Windows PowerShell 5.1 reads it without a BOM.
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$base = 'http://localhost:8080'
$wpcli = Join-Path $root 'tools\wp-cli.phar'
$site = Join-Path $root 'site'
$script:jar = Join-Path $env:TEMP ('wr-smoke-' + [guid]::NewGuid().ToString('N') + '.txt')
$script:pass = 0
$script:fail = @()
$cleanupPosts = New-Object System.Collections.Generic.List[int]
$cleanupEmails = New-Object System.Collections.Generic.List[string]
$cleanupUser = 0
$peso = [string][char]0x20B1

function Check([bool]$Condition, [string]$Label) {
    if ($Condition) { $script:pass++ } else { $script:fail += $Label; Write-Host "  FAIL: $Label" }
}

function Invoke-Req {
    param([string]$Method = 'GET', [string]$Url, [string[]]$Data = @(), [string]$Jar = $script:jar, [switch]$Fresh)
    $bf = Join-Path $env:TEMP 'wr-smoke-body.tmp'
    $hf = Join-Path $env:TEMP 'wr-smoke-head.tmp'
    $a = @('-s', '-o', $bf, '-D', $hf, '-w', '%{http_code}')
    if (-not $Fresh) { $a += @('-c', $Jar, '-b', $Jar) }
    if ($Method -eq 'POST') {
        $a += @('-X', 'POST', $Url)
        foreach ($kv in $Data) { $a += @('--data-urlencode', $kv) }
    } else {
        $a += $Url
    }
    $code = & curl.exe @a
    $hdr = if (Test-Path $hf) { Get-Content $hf -Raw } else { '' }
    $loc = ''
    if ($hdr -match '(?im)^Location:\s*(.+?)\r?$') { $loc = $Matches[1].Trim() }
    $body = if (Test-Path $bf) { [System.IO.File]::ReadAllText($bf) } else { '' }
    return [pscustomobject]@{ Status = [int]$code; Location = $loc; Body = $body }
}

function Get-Nonce([string]$Html) {
    if ($Html -match 'name="_wpnonce"\s+value="([^"]+)"') { return $Matches[1] }
    if ($Html -match 'name="wr_nonce"\s+value="([^"]+)"') { return $Matches[1] }
    return ''
}

function Get-IdFromLocation([string]$Location) {
    if ($Location -match '[?&]id=(\d+)') { return [int]$Matches[1] }
    return 0
}

function Url([string]$Query) { return "$base/wp-admin/admin.php?$Query" }

function Login([string]$User, [string]$Pass, [string]$Jar) {
    $null = Invoke-Req -Url "$base/wp-login.php" -Jar $Jar
    return Invoke-Req -Method POST -Url "$base/wp-login.php" -Jar $Jar -Data @(
        "log=$User", "pwd=$Pass", 'wp-submit=Log In', 'testcookie=1', "redirect_to=$base/wp-admin/"
    )
}

function Invoke-Cleanup {
    $ids = (@($cleanupPosts) | ForEach-Object { [string]$_ }) -join ', '
    $emails = (@($cleanupEmails) | ForEach-Object { "'" + ($_ -replace "[^a-zA-Z0-9@._+-]", '') + "'" }) -join ', '
    $template = @'
<?php
require_once ABSPATH . 'wp-admin/includes/user.php';
$emails = array( __EMAILS__ );
$posts  = array( __POSTS__ );
foreach ( $emails as $email ) {
    $c = WR_Customers::find_by_email( $email );
    if ( $c ) {
        foreach ( WR_Reservations::for_customer( $c ) as $r ) { wp_delete_post( $r['id'], true ); }
        wp_delete_post( $c, true );
    }
}
foreach ( $posts as $id ) { if ( $id ) { wp_delete_post( $id, true ); } }
if ( __USER__ ) { wp_delete_user( __USER__ ); }
update_option( 'wr_currency', "\u{20B1}" );
'@
    $php = $template.Replace('__EMAILS__', $emails).Replace('__POSTS__', $ids).Replace('__USER__', [string]$cleanupUser)
    $file = Join-Path $env:TEMP ('wr-smoke-cleanup-' + [guid]::NewGuid().ToString('N') + '.php')
    [System.IO.File]::WriteAllText($file, $php, (New-Object System.Text.UTF8Encoding($false)))
    & php $wpcli --path=$site eval-file $file | Out-Null
    Remove-Item -Force $file -ErrorAction SilentlyContinue
    $cleanupPosts.Clear()
    $cleanupEmails.Clear()
    $cleanupUser = 0
}

try {
    # ------------------------------------------------------------------
    # Admin login
    # ------------------------------------------------------------------
    $login = Login 'admin' 'admin' $script:jar
    Check ($login.Status -eq 302 -and $login.Location -match '/wp-admin/') 'admin: login redirects to wp-admin'

    $r = Invoke-Req -Url (Url 'page=wr-dashboard')
    Check ($r.Status -eq 200 -and $r.Body -match 'class="wr-topbar"' -and $r.Body -match 'wr-admin-page') 'admin: dashboard renders with plugin shell'
    Check ($r.Body -match 'class="wr-brand__name"[^>]*>WorksPhase<') 'admin: sidebar brand shows the site name'
    Check ($r.Body -match 'page=wr-settings') 'admin: Settings tab visible to administrator'

    # ------------------------------------------------------------------
    # Workspaces CRUD
    # ------------------------------------------------------------------
    $form = Invoke-Req -Url (Url 'page=wr-workspaces&action=new')
    Check ($form.Status -eq 200 -and (Get-Nonce $form.Body) -ne '') 'workspace: new form loads with nonce'
    $nonce = Get-Nonce $form.Body

    # Validation error is shown on the form with old values preserved.
    $bad = Invoke-Req -Method POST -Url (Url 'page=wr-workspaces&action=new') -Data @(
        "_wpnonce=$nonce", '_wp_http_referer=/wp-admin/admin.php?page=wr-workspaces&action=new', 'wr_action=save_workspace',
        'name=', 'type=private_office', 'capacity=2', 'description=Keep this text', 'day_rate=1000', 'month_rate=', 'status=available'
    )
    Check ($bad.Status -eq 200 -and $bad.Body -match 'Please enter a workspace name' -and $bad.Body -match 'Keep this text') 'workspace: validation error redisplays form with old values'

    # Create.
    $created = Invoke-Req -Method POST -Url (Url 'page=wr-workspaces&action=new') -Data @(
        "_wpnonce=$nonce", '_wp_http_referer=/wp-admin/admin.php?page=wr-workspaces&action=new', 'wr_action=save_workspace',
        'name=Smoke Workspace', 'type=dedicated_desk', 'capacity=1', 'description=Temp', 'day_rate=500', 'month_rate=', 'status=available',
        'amenities[]=wifi', 'amenities[]=power'
    )
    $wsId = Get-IdFromLocation $created.Location
    Check ($created.Status -eq 302 -and $created.Location -match 'action=edit' -and $created.Location -match 'wr_notice=created' -and $wsId -gt 0) 'workspace: create redirects to edit with created notice'
    if ($wsId) { $cleanupPosts.Add($wsId) }

    # Follow the redirect like a browser would; the notice comes from the query string.
    $edit = Invoke-Req -Url $created.Location
    Check ($edit.Status -eq 200 -and $edit.Body -match 'value="Smoke Workspace"' -and $edit.Body -match 'wr-notice--success') 'workspace: edit form shows saved values and notice'
    $editNonce = Get-Nonce $edit.Body

    # Update.
    $updated = Invoke-Req -Method POST -Url (Url "page=wr-workspaces&action=edit&id=$wsId") -Data @(
        "_wpnonce=$editNonce", "_wp_http_referer=/wp-admin/admin.php?page=wr-workspaces&action=edit&id=$wsId", 'wr_action=save_workspace',
        'name=Smoke Workspace Edited', 'type=dedicated_desk', 'capacity=2', 'description=Temp updated', 'day_rate=750', 'month_rate=8000', 'status=available', 'amenities[]=wifi'
    )
    Check ($updated.Status -eq 302 -and $updated.Location -match 'wr_notice=saved') 'workspace: update redirects with saved notice'
    $after = Invoke-Req -Url (Url "page=wr-workspaces&action=edit&id=$wsId")
    Check ($after.Body -match 'value="Smoke Workspace Edited"' -and $after.Body -match 'value="8000"') 'workspace: update persisted'

    # Archive from list, then restore from archived list.
    $list = Invoke-Req -Url (Url 'page=wr-workspaces')
    $listNonce = Get-Nonce $list.Body
    $arch = Invoke-Req -Method POST -Url (Url 'page=wr-workspaces') -Data @("_wpnonce=$listNonce", 'wr_action=archive_workspace', "id=$wsId")
    Check ($arch.Status -eq 302 -and $arch.Location -match 'wr_notice=archived') 'workspace: archive redirects with notice'
    $archivedList = Invoke-Req -Url (Url 'page=wr-workspaces&archived=1')
    Check ($archivedList.Body -match 'Smoke Workspace Edited' -and (Get-Nonce $archivedList.Body) -ne '') 'workspace: archived workspace listed under Archived'
    $restoreNonce = Get-Nonce $archivedList.Body
    $rest = Invoke-Req -Method POST -Url (Url 'page=wr-workspaces&archived=1') -Data @("_wpnonce=$restoreNonce", 'wr_action=restore_workspace', "id=$wsId")
    Check ($rest.Status -eq 302 -and $rest.Location -match 'wr_notice=restored' -and $rest.Location -match 'archived=1') 'workspace: restore redirects back to archived list with notice'

    # Missing record redirects instead of rendering a broken page.
    $missing = Invoke-Req -Url (Url 'page=wr-workspaces&action=edit&id=99999999')
    Check ($missing.Status -eq 302 -and $missing.Location -match 'wr_error=not_found') 'workspace: edit of missing record redirects with not_found'

    # ------------------------------------------------------------------
    # Customers CRUD
    # ------------------------------------------------------------------
    $cemail = 'smoke.customer.' + [guid]::NewGuid().ToString('N').Substring(0, 8) + '@example.com'
    $cleanupEmails.Add($cemail)
    $cform = Invoke-Req -Url (Url 'page=wr-customers&action=new')
    $cnonce = Get-Nonce $cform.Body
    Check ($cform.Status -eq 200 -and $cnonce -ne '') 'customer: new form loads with nonce'

    $cdup = Invoke-Req -Method POST -Url (Url 'page=wr-customers&action=new') -Data @(
        "_wpnonce=$cnonce", 'wr_action=save_customer', 'name=Duplicate Email', 'email=maria@example.com', 'phone=1', 'company=', 'notes='
    )
    Check ($cdup.Status -eq 200 -and $cdup.Body -match 'already exists' -and $cdup.Body -match 'Duplicate Email') 'customer: duplicate email redisplays form with error'

    $ccreated = Invoke-Req -Method POST -Url (Url 'page=wr-customers&action=new') -Data @(
        "_wpnonce=$cnonce", 'wr_action=save_customer', 'name=Smoke Customer', "email=$cemail", 'phone=09170000000', 'company=Smoke Co', 'notes=Temp notes'
    )
    $custId = Get-IdFromLocation $ccreated.Location
    Check ($ccreated.Status -eq 302 -and $ccreated.Location -match 'action=view' -and $ccreated.Location -match 'wr_notice=created' -and $custId -gt 0) 'customer: create redirects to view with created notice'
    if ($custId) { $cleanupPosts.Add($custId) }

    $cview = Invoke-Req -Url (Url "page=wr-customers&action=view&id=$custId")
    Check ($cview.Status -eq 200 -and $cview.Body -match 'Smoke Customer' -and $cview.Body -match 'Temp notes') 'customer: view page renders details'

    $cedit = Invoke-Req -Url (Url "page=wr-customers&action=edit&id=$custId")
    $ceditNonce = Get-Nonce $cedit.Body
    $cupdated = Invoke-Req -Method POST -Url (Url "page=wr-customers&action=edit&id=$custId") -Data @(
        "_wpnonce=$ceditNonce", 'wr_action=save_customer', 'name=Smoke Customer Edited', "email=$cemail", 'phone=09171111111', 'company=', 'notes=Updated'
    )
    Check ($cupdated.Status -eq 302 -and $cupdated.Location -match 'wr_notice=saved') 'customer: update redirects with saved notice'

    $clist = Invoke-Req -Url (Url 'page=wr-customers')
    $clistNonce = Get-Nonce $clist.Body
    $carch = Invoke-Req -Method POST -Url (Url 'page=wr-customers') -Data @("_wpnonce=$clistNonce", 'wr_action=archive_customer', "id=$custId")
    Check ($carch.Status -eq 302 -and $carch.Location -match 'wr_notice=archived') 'customer: archive redirects with notice'
    $carchList = Invoke-Req -Url (Url 'page=wr-customers&archived=1')
    $crestoreNonce = Get-Nonce $carchList.Body
    $crest = Invoke-Req -Method POST -Url (Url 'page=wr-customers&archived=1') -Data @("_wpnonce=$crestoreNonce", 'wr_action=restore_customer', "id=$custId")
    Check ($crest.Status -eq 302 -and $crest.Location -match 'wr_notice=restored') 'customer: restore redirects with notice'
    $cviewMissing = Invoke-Req -Url (Url 'page=wr-customers&action=view&id=99999999')
    Check ($cviewMissing.Status -eq 302 -and $cviewMissing.Location -match 'wr_error=not_found') 'customer: view of missing record redirects with not_found'

    # ------------------------------------------------------------------
    # Reservations CRUD, conflict checking and approve/reject
    # ------------------------------------------------------------------
    $rform = Invoke-Req -Url (Url 'page=wr-reservations&action=new')
    $rnonce = Get-Nonce $rform.Body
    Check ($rform.Status -eq 200 -and $rnonce -ne '' -and $rform.Body -match 'Smoke Workspace Edited' -and $rform.Body -match 'Smoke Customer Edited') 'reservation: new form loads active customers/workspaces'

    $rcreated = Invoke-Req -Method POST -Url (Url 'page=wr-reservations&action=new') -Data @(
        "_wpnonce=$rnonce", 'wr_action=save_reservation', "customer_id=$custId", "workspace_id=$wsId",
        'rental_type=day', 'start=2027-06-01', 'end=2027-06-03', 'amount=', 'status=pending', 'notes=Smoke reservation'
    )
    $resId = Get-IdFromLocation $rcreated.Location
    Check ($rcreated.Status -eq 302 -and $rcreated.Location -match 'action=view' -and $rcreated.Location -match 'wr_notice=created' -and $resId -gt 0) 'reservation: create redirects to view with created notice'
    if ($resId) { $cleanupPosts.Add($resId) }

    $rview = Invoke-Req -Url (Url "page=wr-reservations&action=view&id=$resId")
    Check ($rview.Status -eq 200 -and $rview.Body -match 'Daily . 3 days' -and $rview.Body -match '2,250') 'reservation: auto amount 3 days x 750 = 2,250'

    # Overlapping reservation is rejected and the form keeps the entered values.
    $rconflict = Invoke-Req -Method POST -Url (Url 'page=wr-reservations&action=new') -Data @(
        "_wpnonce=$rnonce", 'wr_action=save_reservation', "customer_id=$custId", "workspace_id=$wsId",
        'rental_type=day', 'start=2027-06-03', 'end=2027-06-04', 'amount=', 'status=pending', 'notes=Overlap attempt'
    )
    Check ($rconflict.Status -eq 200 -and $rconflict.Body -match "overlap with reservation #$resId" -and $rconflict.Body -match 'Overlap attempt' -and $rconflict.Body -match 'value="2027-06-03"') 'reservation: conflict redisplays form with message and values'

    # Non-blocking overlapping reservation can be created.
    $rrejected = Invoke-Req -Method POST -Url (Url 'page=wr-reservations&action=new') -Data @(
        "_wpnonce=$rnonce", 'wr_action=save_reservation', "customer_id=$custId", "workspace_id=$wsId",
        'rental_type=day', 'start=2027-06-02', 'end=2027-06-04', 'amount=100', 'status=rejected', 'notes=Rejected overlap'
    )
    $rejId = Get-IdFromLocation $rrejected.Location
    Check ($rrejected.Status -eq 302 -and $rejId -gt 0) 'reservation: rejected reservation may overlap'
    if ($rejId) { $cleanupPosts.Add($rejId) }

    # The detail view only offers approve/reject for pending requests, so post the
    # approve action for the rejected overlapping reservation directly: it must be refused.
    # Any page with a list action form provides a valid wr_item_action nonce.
    $listForm = Invoke-Req -Url (Url 'page=wr-reservations')
    $itemNonce = Get-Nonce $listForm.Body
    $badApprove = Invoke-Req -Method POST -Url (Url "page=wr-reservations&action=view&id=$rejId") -Data @("_wpnonce=$itemNonce", 'wr_action=approve_reservation', "id=$rejId")
    Check ($badApprove.Status -eq 302 -and $badApprove.Location -match 'wr_error=conflict' -and $badApprove.Location -match "wr_ref=$resId") 'reservation: conflicting approval redirects with conflict and reference id'
    $rejAfter = Invoke-Req -Url (Url "page=wr-reservations&action=view&id=$rejId&wr_error=conflict&wr_ref=$resId")
    Check ($rejAfter.Body -match 'wr-chip--rejected' -and $rejAfter.Body -match "overlap with reservation #$resId") 'reservation: failed approval leaves status rejected and shows conflict'

    # Approve the pending reservation from the detail view.
    $approve = Invoke-Req -Method POST -Url (Url "page=wr-reservations&action=view&id=$resId") -Data @("_wpnonce=$itemNonce", 'wr_action=approve_reservation', "id=$resId")
    Check ($approve.Status -eq 302 -and $approve.Location -match 'wr_notice=approved' -and $approve.Location -match "id=$resId") 'reservation: approve redirects with approved notice'
    $resAfter = Invoke-Req -Url (Url "page=wr-reservations&action=view&id=$resId&wr_notice=approved")
    Check ($resAfter.Body -match 'wr-chip--approved') 'reservation: approval persisted'

    # Reject from the list under the pending filter.
    $another = Invoke-Req -Method POST -Url (Url 'page=wr-reservations&action=new') -Data @(
        "_wpnonce=$rnonce", 'wr_action=save_reservation', "customer_id=$custId", "workspace_id=$wsId",
        'rental_type=day', 'start=2027-06-10', 'end=2027-06-11', 'amount=', 'status=pending', 'notes=Second pending'
    )
    $anotherId = Get-IdFromLocation $another.Location
    Check ($another.Status -eq 302 -and $anotherId -gt 0) 'reservation: second pending created'
    if ($anotherId) { $cleanupPosts.Add($anotherId) }
    $rlist = Invoke-Req -Url (Url 'page=wr-reservations&status=pending')
    $rlistNonce = Get-Nonce $rlist.Body
    $reject = Invoke-Req -Method POST -Url (Url 'page=wr-reservations&status=pending') -Data @("_wpnonce=$rlistNonce", 'wr_action=reject_reservation', "id=$anotherId", 'wr_filter=pending')
    Check ($reject.Status -eq 302 -and $reject.Location -match 'wr_notice=rejected' -and $reject.Location -match 'status=pending') 'reservation: reject from list redirects back to filter with notice'

    # Edit the rejected reservation.
    $redit = Invoke-Req -Url (Url "page=wr-reservations&action=edit&id=$anotherId")
    $reditNonce = Get-Nonce $redit.Body
    $rupdated = Invoke-Req -Method POST -Url (Url "page=wr-reservations&action=edit&id=$anotherId") -Data @(
        "_wpnonce=$reditNonce", 'wr_action=save_reservation', "customer_id=$custId", "workspace_id=$wsId",
        'rental_type=day', 'start=2027-06-10', 'end=2027-06-12', 'amount=1500', 'status=rejected', 'notes=Edited rejected'
    )
    Check ($rupdated.Status -eq 302 -and $rupdated.Location -match 'wr_notice=saved') 'reservation: edit redirects with saved notice'
    $rupdatedView = Invoke-Req -Url (Url "page=wr-reservations&action=view&id=$anotherId&wr_notice=saved")
    Check ($rupdatedView.Body -match 'Edited rejected' -and $rupdatedView.Body -match '1,500') 'reservation: edit persisted'

    # Delete of a workspace/customer with reservations is blocked.
    $wsList = Invoke-Req -Url (Url 'page=wr-workspaces')
    $wsListNonce = Get-Nonce $wsList.Body
    $delBlocked = Invoke-Req -Method POST -Url (Url 'page=wr-workspaces') -Data @("_wpnonce=$wsListNonce", 'wr_action=delete_workspace', "id=$wsId")
    Check ($delBlocked.Status -eq 302 -and $delBlocked.Location -match 'wr_error=has_reservations') 'workspace: delete blocked while reservations exist'
    $custList = Invoke-Req -Url (Url 'page=wr-customers')
    $custListNonce = Get-Nonce $custList.Body
    $delCustBlocked = Invoke-Req -Method POST -Url (Url 'page=wr-customers') -Data @("_wpnonce=$custListNonce", 'wr_action=delete_customer', "id=$custId")
    Check ($delCustBlocked.Status -eq 302 -and $delCustBlocked.Location -match 'wr_error=has_reservations') 'customer: delete blocked while reservations exist'

    # Missing record guards for reservations.
    $rmissing = Invoke-Req -Url (Url 'page=wr-reservations&action=view&id=99999999')
    Check ($rmissing.Status -eq 302 -and $rmissing.Location -match 'wr_error=not_found') 'reservation: view of missing record redirects with not_found'

    # Bad nonce is rejected before any write.
    $badNonce = Invoke-Req -Method POST -Url (Url 'page=wr-workspaces&action=new') -Data @(
        '_wpnonce=badnonce', 'wr_action=save_workspace', 'name=Should Not Exist', 'type=private_office', 'capacity=1', 'day_rate=1', 'status=available'
    )
    Check ($badNonce.Status -ge 400 -and $badNonce.Body -match 'link you followed has expired') 'security: bad nonce is rejected'

    # ------------------------------------------------------------------
    # Settings and staff access
    # ------------------------------------------------------------------
    $settings = Invoke-Req -Url (Url 'page=wr-settings')
    $sNonce = Get-Nonce $settings.Body
    Check ($settings.Status -eq 200 -and $sNonce -ne '') 'settings: page loads for administrator'
    $badCurrency = Invoke-Req -Method POST -Url (Url 'page=wr-settings') -Data @("_wpnonce=$sNonce", 'wr_action=save_settings', 'currency=TOOLONGCODE')
    Check ($badCurrency.Status -eq 200 -and $badCurrency.Body -match 'characters' -and $badCurrency.Body -match 'value="TOOLONGCODE"') 'settings: invalid currency redisplays form with error'
    $goodCurrency = Invoke-Req -Method POST -Url (Url 'page=wr-settings') -Data @("_wpnonce=$sNonce", 'wr_action=save_settings', 'currency=PHP')
    Check ($goodCurrency.Status -eq 302 -and $goodCurrency.Location -match 'wr_notice=settings') 'settings: valid currency redirects with notice'
    $publicAfter = Invoke-Req -Url "$base/workspaces/private-office-a/"
    Check ($publicAfter.Body -match 'PHP1,500') 'settings: public workspace page uses the new currency label'
    $restoreCurrency = Invoke-Req -Method POST -Url (Url 'page=wr-settings') -Data @("_wpnonce=$sNonce", 'wr_action=save_settings', "currency=$peso")
    Check ($restoreCurrency.Status -eq 302) 'settings: currency restored'

    # Rental staff: can use the four rental pages, cannot access Settings, lands on the rentals dashboard.
    $staffName = 'wr_smoke_staff_' + [guid]::NewGuid().ToString('N').Substring(0, 6)
    $staffPass = 'Staff-Smoke-Pass-123!'
    $staffId = [int](& php $wpcli --path=$site user create $staffName "$staffName@example.com" --role=rental_staff "--user_pass=$staffPass" --porcelain)
    if ($staffId -gt 0) { $cleanupUser = $staffId }
    Check ($staffId -gt 0) 'staff: temporary rental_staff user created'
    $staffJar = Join-Path $env:TEMP ('wr-smoke-staff-' + [guid]::NewGuid().ToString('N') + '.txt')
    $staffLogin = Login $staffName $staffPass $staffJar
    Check ($staffLogin.Status -eq 302 -and $staffLogin.Location -match '/wp-admin/') 'staff: login works'
    $staffHome = Invoke-Req -Url "$base/wp-admin/" -Jar $staffJar
    Check ($staffHome.Status -eq 302 -and $staffHome.Location -match 'page=wr-dashboard') 'staff: wp-admin index redirects to rentals dashboard'
    $staffDash = Invoke-Req -Url (Url 'page=wr-dashboard') -Jar $staffJar
    Check ($staffDash.Status -eq 200 -and $staffDash.Body -match 'class="wr-topbar"' -and $staffDash.Body -notmatch 'page=wr-settings') 'staff: dashboard renders without Settings tab'
    Check ($staffDash.Body -match 'page=wr-messages') 'staff: Messages tab visible'
    foreach ($p in @('wr-workspaces', 'wr-customers', 'wr-reservations', 'wr-messages')) {
        $pr = Invoke-Req -Url (Url "page=$p") -Jar $staffJar
        Check ($pr.Status -eq 200 -and $pr.Body -match 'class="wr-topbar"') "staff: can open $p"
    }
    $staffSettings = Invoke-Req -Url (Url 'page=wr-settings') -Jar $staffJar
    Check ($staffSettings.Status -ge 400 -and $staffSettings.Body -match 'not allowed to access this page') 'staff: blocked from Settings page'
    $staffPostSettings = Invoke-Req -Method POST -Url (Url 'page=wr-settings') -Jar $staffJar -Data @(
        "_wpnonce=$sNonce", 'wr_action=save_settings', 'currency=HACK'
    )
    Check ($staffPostSettings.Status -ge 400) 'staff: blocked from posting settings'
    Remove-Item -Force $staffJar -ErrorAction SilentlyContinue

    # ------------------------------------------------------------------
    # Public inquiry: success, conflict, honeypot and invalid nonce
    # ------------------------------------------------------------------
    $inquiryEmail = 'smoke.inquiry.' + [guid]::NewGuid().ToString('N').Substring(0, 8) + '@example.com'
    $cleanupEmails.Add($inquiryEmail)
    $pubJar = Join-Path $env:TEMP ('wr-smoke-pub-' + [guid]::NewGuid().ToString('N') + '.txt')
    # Fresh visitor session. The slug comes from the first title the workspace was saved with.
    $wsPublic = Invoke-Req -Url "$base/workspaces/smoke-workspace/" -Fresh -Jar $pubJar
    Check ($wsPublic.Status -eq 200) 'public: temporary workspace page loads for visitors'
    $inonce = Get-Nonce $wsPublic.Body
    Check ($wsPublic.Status -eq 200 -and $wsPublic.Body -match 'name="action" value="wr_inquiry"' -and $inonce -ne '') 'public: inquiry form renders on the workspace page'

    $inq = Invoke-Req -Method POST -Url "$base/wp-admin/admin-post.php" -Jar $pubJar -Data @(
        'action=wr_inquiry', "workspace_id=$wsId", "wr_nonce=$inonce", 'wr_website=', 'name=Smoke Inquiry', "email=$inquiryEmail",
        'phone=09178888888', 'rental_type=day', 'start=2027-07-01', 'end=2027-07-02', 'message=Public smoke inquiry'
    )
    Check ($inq.Status -eq 302 -and $inq.Location -match 'inquiry=success') 'public: inquiry success redirects with success notice'

    $inqConflict = Invoke-Req -Method POST -Url "$base/wp-admin/admin-post.php" -Jar $pubJar -Data @(
        'action=wr_inquiry', "workspace_id=$wsId", "wr_nonce=$inonce", 'wr_website=', 'name=Another Inquiry', 'email=another.inquiry@example.com',
        'phone=09178888888', 'rental_type=day', 'start=2027-07-02', 'end=2027-07-03', 'message=Overlap inquiry'
    )
    Check ($inqConflict.Status -eq 302 -and $inqConflict.Location -match 'inquiry=conflict') 'public: overlapping inquiry redirects with conflict notice'

    $inqSpam = Invoke-Req -Method POST -Url "$base/wp-admin/admin-post.php" -Jar $pubJar -Data @(
        'action=wr_inquiry', "workspace_id=$wsId", "wr_nonce=$inonce", 'wr_website=http://spam.example', 'name=Spam Bot', 'email=spam.bot.smoke@example.com',
        'phone=09178888888', 'rental_type=day', 'start=2027-07-05', 'end=2027-07-06', 'message=Spam'
    )
    Check ($inqSpam.Status -eq 302 -and $inqSpam.Location -match 'inquiry=success') 'public: honeypot pretends success'

    $inqBadNonce = Invoke-Req -Method POST -Url "$base/wp-admin/admin-post.php" -Jar $pubJar -Data @(
        'action=wr_inquiry', "workspace_id=$wsId", 'wr_nonce=badnonce', 'wr_website=', 'name=Bad Nonce', 'email=bad.nonce.smoke@example.com',
        'phone=09178888888', 'rental_type=day', 'start=2027-07-08', 'end=2027-07-09', 'message=Bad nonce'
    )
    Check ($inqBadNonce.Status -eq 302 -and $inqBadNonce.Location -match 'inquiry=invalid') 'public: bad nonce rejected with invalid notice'

    $inqNotice = Invoke-Req -Url "$base/workspaces/smoke-workspace/?inquiry=success" -Jar $pubJar
    Check ($inqNotice.Body -match 'alert--success' -and $inqNotice.Body -match 'inquiry has been received') 'public: success notice renders on the workspace page'

    # The inquiry created a customer and a pending reservation: check the dashboard sees it, then clean up.
    $dashAfter = Invoke-Req -Url (Url 'page=wr-dashboard')
    Check ($dashAfter.Body -match 'Smoke Inquiry') 'public: inquiry appears on the dashboard as a recent booking'
    Remove-Item -Force $pubJar -ErrorAction SilentlyContinue
    Invoke-Cleanup

    # ------------------------------------------------------------------
    # Contact page form -> Rentals -> Messages
    # ------------------------------------------------------------------
    $contactPage = Invoke-Req -Url "$base/contact/" -Fresh -Jar ($ctJar = Join-Path $env:TEMP ('wr-smoke-ct-' + [guid]::NewGuid().ToString('N') + '.txt'))
    Check ($contactPage.Status -eq 200 -and $contactPage.Body -match 'id="contact-form"' -and $contactPage.Body -match 'value="wr_contact"') 'contact: form renders on the contact page'
    $ctNonce = ''
    if ($contactPage.Body -match 'name="wr_contact_nonce" value="([^"]+)"') { $ctNonce = $Matches[1] }
    Check ($ctNonce -ne '') 'contact: form has a nonce'

    $ctSubject = 'Smoke subject ' + [guid]::NewGuid().ToString('N').Substring(0, 6)
    $ctSent = Invoke-Req -Method POST -Url "$base/wp-admin/admin-post.php" -Jar $ctJar -Data @(
        'action=wr_contact', "wr_contact_nonce=$ctNonce", 'wr_website=', 'name=Smoke Contact', 'email=smoke.contact@example.com',
        'phone=09171231234', "subject=$ctSubject", 'message=Hello from the smoke test.'
    )
    Check ($ctSent.Status -eq 302 -and $ctSent.Location -match 'contact=success') 'contact: valid message redirects with success notice'

    $ctBad = Invoke-Req -Method POST -Url "$base/wp-admin/admin-post.php" -Jar $ctJar -Data @(
        'action=wr_contact', "wr_contact_nonce=$ctNonce", 'wr_website=', 'name=', 'email=not-an-email', 'phone=', 'subject=', 'message='
    )
    Check ($ctBad.Status -eq 302 -and $ctBad.Location -match 'contact=invalid') 'contact: empty form redirects with invalid notice'

    $ctSpam = Invoke-Req -Method POST -Url "$base/wp-admin/admin-post.php" -Jar $ctJar -Data @(
        'action=wr_contact', "wr_contact_nonce=$ctNonce", 'wr_website=http://spam.example', 'name=Spam Bot', 'email=spam.contact@example.com',
        'phone=', 'subject=spam', 'message=spam'
    )
    Check ($ctSpam.Status -eq 302 -and $ctSpam.Location -match 'contact=success') 'contact: honeypot pretends success'

    $ctBadNonce = Invoke-Req -Method POST -Url "$base/wp-admin/admin-post.php" -Jar $ctJar -Data @(
        'action=wr_contact', 'wr_contact_nonce=badnonce', 'wr_website=', 'name=Bad Nonce', 'email=bad.contact@example.com',
        'phone=', 'subject=', 'message=bad nonce'
    )
    Check ($ctBadNonce.Status -eq 302 -and $ctBadNonce.Location -match 'contact=invalid') 'contact: bad nonce redirects with invalid notice'

    $ctNotice = Invoke-Req -Url "$base/contact/?contact=success" -Jar $ctJar
    Check ($ctNotice.Body -match 'alert--success' -and $ctNotice.Body -match 'message has been sent') 'contact: success notice renders on the contact page'
    $ctNoticeBad = Invoke-Req -Url "$base/contact/?contact=invalid" -Jar $ctJar
    Check ($ctNoticeBad.Body -match 'alert--error' -and $ctNoticeBad.Body -match 'Please check the form') 'contact: error notice renders on the contact page'

    $msgList = Invoke-Req -Url (Url 'page=wr-messages')
    Check ($msgList.Status -eq 200 -and $msgList.Body -match 'Smoke Contact' -and $msgList.Body -match [regex]::Escape($ctSubject) -and $msgList.Body -match 'Hello from the smoke test') 'messages: dashboard lists the contact message'
    Check ($msgList.Body -notmatch 'Spam Bot' -and $msgList.Body -notmatch 'Bad Nonce') 'messages: honeypot and bad nonce messages were not saved'
    $msgNonce = Get-Nonce $msgList.Body
    $msgId = 0
    if ($msgList.Body -match 'name="id" value="(\d+)"') { $msgId = [int]$Matches[1] }
    if ($msgId) { $cleanupPosts.Add($msgId) }
    $msgDel = Invoke-Req -Method POST -Url (Url 'page=wr-messages') -Data @("_wpnonce=$msgNonce", 'wr_action=delete_message', "id=$msgId")
    Check ($msgDel.Status -eq 302 -and $msgDel.Location -match 'wr_notice=deleted') 'messages: delete redirects with notice'
    $msgAfter = Invoke-Req -Url (Url 'page=wr-messages')
    Check ($msgAfter.Body -notmatch 'Smoke Contact') 'messages: deleted message is gone'
    Remove-Item -Force $ctJar -ErrorAction SilentlyContinue

    # ------------------------------------------------------------------
    # Blog: the posts page at /rates/, single articles, native wp-admin publishing
    # ------------------------------------------------------------------
    $blog = Invoke-Req -Url "$base/rates/"
    Check ($blog.Status -eq 200 -and $blog.Body -match 'class="post-card"' -and $blog.Body -match '<h1[^>]*>Blog</h1>') 'blog: posts page lists articles as cards'
    Check ($blog.Body -match 'class="nav__link is-active"[^>]*>Blog<') 'blog: nav shows the Blog pill as active'
    Check ($blog.Body -match 'pages\.css') 'blog: blog styles loaded'

    $postSlug = 'smoke-article-' + [guid]::NewGuid().ToString('N').Substring(0, 8)
    $postTitle = 'Smoke Article ' + [guid]::NewGuid().ToString('N').Substring(0, 6)
    $postId = [int](& php $wpcli --path=$site post create --post_type=post --post_status=publish --post_title="$postTitle" --post_name=$postSlug --post_content="Smoke test body." --porcelain)
    Check ($postId -gt 0) 'blog: a post can be created natively (wp post create)'
    if ($postId -gt 0) { $cleanupPosts.Add($postId) }

    $blog2 = Invoke-Req -Url "$base/rates/"
    Check ($blog2.Body -match [regex]::Escape($postTitle)) 'blog: new post appears on the posts page'
    $single = Invoke-Req -Url "$base/$postSlug/"
    Check ($single.Status -eq 200 -and $single.Body -match 'article__title' -and $single.Body -match [regex]::Escape($postTitle) -and $single.Body -match 'class="nav__link is-active"[^>]*>Blog<' -and $single.Body -match 'Smoke test body' -and $single.Body -match '← All articles') 'blog: single article renders with title, content and back link'
    $catUrl = ''
    if ( $single.Body -match 'href="([^"]+)"[^>]*>Uncategorized<' ) { $catUrl = $Matches[1] }
    if ( $catUrl -eq '' ) { $catUrl = "$base/category/uncategorized/" }
    $catPage = Invoke-Req -Url $catUrl
    Check ($catPage.Status -eq 200 -and $catPage.Body -match [regex]::Escape($postTitle)) 'blog: category archive lists the post'
    $feed = Invoke-Req -Url "$base/rates/feed/"
    Check ($feed.Status -eq 200 -and $feed.Body -match '<rss') 'blog: posts page has a feed'
    Remove-Item -Force $script:jar -ErrorAction SilentlyContinue
} catch {
    $script:fail += 'Uncaught: ' + $_.Exception.Message
    Write-Host ('  FAIL: uncaught ' + $_.Exception.Message)
} finally {
    if ($cleanupPosts.Count -gt 0 -or $cleanupEmails.Count -gt 0 -or $cleanupUser -gt 0) {
        Invoke-Cleanup
    }
    Remove-Item -Force $script:jar -ErrorAction SilentlyContinue
}

Write-Host "Admin/public HTTP smoke tests: $($script:pass) passed, $($script:fail.Count) failed."
if ($script:fail.Count -gt 0) {
    Write-Host 'Failed checks:'
    $script:fail | ForEach-Object { Write-Host " - $_" }
    exit 1
}
Write-Host 'All admin/public HTTP smoke tests passed.'
