$ErrorActionPreference = 'Stop'
$assets = 'd:\xammp1\htdocs\erpbk\docs\btn-diagram-assets'
$out = 'd:\xammp1\htdocs\erpbk\docs\rider-module-button-diagram.docx'
if (Test-Path $out) { Remove-Item $out -Force }

$word = $null
$doc = $null
try {
  $word = New-Object -ComObject Word.Application
  $word.Visible = $false
  $word.DisplayAlerts = 0
  $doc = $word.Documents.Add()
  $doc.PageSetup.PageWidth = $word.CentimetersToPoints(21)
  $doc.PageSetup.PageHeight = $word.CentimetersToPoints(29.7)
  $doc.PageSetup.TopMargin = $word.CentimetersToPoints(1.4)
  $doc.PageSetup.BottomMargin = $word.CentimetersToPoints(1.4)
  $doc.PageSetup.LeftMargin = $word.CentimetersToPoints(1.5)
  $doc.PageSetup.RightMargin = $word.CentimetersToPoints(1.5)

  $sel = $word.Selection
  $sel.Font.Name = 'Segoe UI'
  $sel.Font.Size = 11
  $sel.Font.Color = 3542543

  function Write-Text([string]$text, [int]$size, [bool]$bold, [int]$color) {
    $sel.Font.Name = 'Segoe UI'
    $sel.Font.Size = $size
    $sel.Font.Bold = $bold
    $sel.Font.Color = $color
    $sel.TypeText($text)
  }

  function Add-Para([string]$text, [int]$size, [bool]$bold, [int]$color) {
    Write-Text $text $size $bold $color
    $sel.TypeParagraph()
  }

  function Add-Picture([string]$file, [double]$widthPt) {
    $path = Join-Path $assets $file
    if (-not (Test-Path $path)) { throw "Missing image $path" }
    $sel.EndKey(6) | Out-Null
    $shape = $sel.InlineShapes.AddPicture($path, $false, $true)
    $shape.LockAspectRatio = -1
    $shape.Width = $widthPt
    return $shape
  }

  function Set-Cell($cell, [string]$file, [string]$title, [string]$size, [string]$meta, [double]$picWidth) {
    $cell.Range.Text = "$title`r$size`r$meta"
    $cell.VerticalAlignment = 1
    if ($file) {
      $path = Join-Path $assets $file
      if (-not (Test-Path $path)) { throw "Missing image $path" }
      $insert = $cell.Range
      $insert.Collapse(1)
      $shape = $insert.InlineShapes.AddPicture($path, $false, $true)
      $shape.LockAspectRatio = -1
      $shape.Width = $picWidth
      $afterPic = $shape.Range
      $afterPic.Collapse(0)
      $afterPic.InsertAfter("`r")
    }
    $cell.Range.ParagraphFormat.Alignment = 1
    $cell.Range.Font.Name = 'Segoe UI'
    $paras = $cell.Range.Paragraphs
    if ($paras.Count -ge 2) {
      $paras.Item(2).Range.Font.Bold = $true
      $paras.Item(2).Range.Font.Size = 11
      $paras.Item(2).Range.Font.Color = 3542543
    }
    if ($paras.Count -ge 3) {
      $paras.Item(3).Range.Font.Bold = $true
      $paras.Item(3).Range.Font.Size = 12
      $paras.Item(3).Range.Font.Color = 9317150
    }
    if ($paras.Count -ge 4) {
      $paras.Item(4).Range.Font.Bold = $false
      $paras.Item(4).Range.Font.Size = 9
      $paras.Item(4).Range.Font.Color = 8356433
    }
  }

  function Add-CardGrid($cards, [int]$cols, [double]$picWidth) {
    $rows = [Math]::Ceiling($cards.Count / $cols)
    $table = $doc.Tables.Add($sel.Range, $rows, $cols)
    $table.Borders.Enable = $true
    $table.AllowAutoFit = $true
    $table.Rows.AllowBreakAcrossPages = $false
    $table.Range.Font.Name = 'Segoe UI'
    for ($i = 0; $i -lt $cards.Count; $i++) {
      $r = [Math]::Floor($i / $cols) + 1
      $c = ($i % $cols) + 1
      $card = $cards[$i]
      Set-Cell $table.Cell($r, $c) $card.File $card.Title $card.Size $card.Meta $picWidth
    }
    $sel.EndKey(6) | Out-Null
    $sel.TypeParagraph()
  }

  function Add-CardTable($cards, [int]$cols, [double]$picWidth) {
    $full = [Math]::Floor($cards.Count / $cols) * $cols
    if ($full -gt 0) {
      $head = @()
      for ($i = 0; $i -lt $full; $i++) { $head += ,$cards[$i] }
      Add-CardGrid $head $cols $picWidth
    }
    $restCount = $cards.Count - $full
    if ($restCount -gt 0) {
      $rest = @()
      for ($i = $full; $i -lt $cards.Count; $i++) { $rest += ,$cards[$i] }
      Add-CardGrid $rest $restCount $picWidth
    }
  }

  function Add-SpecTable($pairs) {
    $table = $doc.Tables.Add($sel.Range, $pairs.Count, 2)
    $table.Borders.Enable = $true
    for ($i = 0; $i -lt $pairs.Count; $i++) {
      $table.Cell($i + 1, 1).Range.Text = $pairs[$i][0]
      $table.Cell($i + 1, 2).Range.Text = $pairs[$i][1]
      $table.Cell($i + 1, 1).Range.Font.Size = 10
      $table.Cell($i + 1, 2).Range.Font.Size = 10
      $table.Cell($i + 1, 2).Range.Font.Bold = $true
    }
    $sel.EndKey(6) | Out-Null
    $sel.TypeParagraph()
  }

  $navy = 9317150
  $ink = 3542543
  $muted = 8356433

  Add-Para 'Rider Module Button Size Diagram' 22 $true $navy
  Add-Para 'FleetValue ERP  |  Express Fast Delivery Service L.L.C  |  photos and sizes measured 25 Dec 2026' 10 $false $muted
  Add-Para 'Each picture is a live screenshot of the button. The size written under the picture is the button CSS size: width follows the label, height is fixed. Rider profile pages use zoom 0.8, so a 31px profile button appears about 24.8px tall on screen. List and rider report buttons are not zoomed, so 36px is also the on-screen height.' 10 $false $ink

  Add-Para '1. Profile action button' 14 $true $navy

  $anat = $doc.Tables.Add($sel.Range, 1, 2)
  $anat.Borders.Enable = $true
  Set-Cell $anat.Cell(1, 1) 'anat-print.png' 'Print  |  Visa Expense' '66.9px wide  x  31px high' 'Padding 6px 7px  |  radius 10px  |  font 700 / 13.25px  |  icon 15px  |  border 1px #93C5FD  |  underline 4px #2563EB' 150
  Set-Cell $anat.Cell(1, 2) 'anat-delete.png' 'Delete Selected  |  danger' '136.9px wide  x  31px high' 'Padding 6px 7px  |  radius 10px  |  font 700 / 13.25px  |  text #DC2626  |  border 1px #FCA5A5  |  underline 4px #DC2626' 190
  $sel.EndKey(6) | Out-Null
  $sel.TypeParagraph()

  Add-Para '2. List action button' 14 $true $navy
  $anat2 = $doc.Tables.Add($sel.Range, 1, 2)
  $anat2.Borders.Enable = $true
  Set-Cell $anat2.Cell(1, 1) 'anat-actions.png' 'Actions  |  Riders list' '95.3px wide  x  36px high' 'Padding 0 12px  |  radius 9px  |  font 700 / 13px  |  icon 16px  |  border 1px #93C5FD  |  underline 4px #2563EB' 170
  Set-Cell $anat2.Cell(1, 2) 'list-icon.png' 'Copy  |  icon button' '36px wide  x  36px high' 'Padding 0  |  radius 9px  |  icon 15-16px  |  square icon button  |  border 1px #93C5FD  |  underline 4px #2563EB' 90
  $sel.EndKey(6) | Out-Null
  $sel.TypeParagraph()
  Add-Para 'Width is measured from the live button. A longer label makes a wider button. Height stays fixed.' 10 $false $muted

  $sel.InsertBreak(7) | Out-Null
  Add-Para '3. Visa Expense toolbar' 14 $true $navy
  Add-Para 'Profile buttons, height 31px. Gap between buttons 10px. Space above and below the row about 20px.' 10 $false $ink
  Add-Picture 'visa-toolbar-row.png' 468 | Out-Null
  $sel.TypeParagraph()
  Add-CardTable @(
    @{ File = 'visa-delete.png'; Title = 'Delete Selected'; Size = '136.9 x 31 px'; Meta = 'Danger  |  padding 6px 7px  |  radius 10px' },
    @{ File = 'visa-labour.png'; Title = 'Labour Contract'; Size = '138.8 x 31 px'; Meta = 'Blue action  |  padding 6px 7px  |  radius 10px' },
    @{ File = 'visa-print.png'; Title = 'Print'; Size = '66.9 x 31 px'; Meta = 'Blue action  |  padding 6px 7px  |  radius 10px' },
    @{ File = 'visa-pdf.png'; Title = 'PDF'; Size = '62.4 x 31 px'; Meta = 'Blue action  |  padding 6px 7px  |  radius 10px' },
    @{ File = 'visa-expense.png'; Title = 'Expense'; Size = '90.3 x 31 px'; Meta = 'Blue action  |  padding 6px 7px  |  radius 10px' },
    @{ File = 'email-send.png'; Title = 'Send  |  Emails'; Size = '68.7 x 31 px'; Meta = 'Green #16A34A  |  no underline  |  radius 10px' }
  ) 3 96

  Add-Para '4. Profile tabs and history subtabs' 14 $true $navy
  Add-Picture 'history-toolbar-row.png' 468 | Out-Null
  $sel.TypeParagraph()
  Add-CardTable @(
    @{ File = 'tab-idle-history.png'; Title = 'History tab  |  idle'; Size = '75.9 x 31 px'; Meta = 'Padding 6px 4px  |  font 600 / 13.25px' },
    @{ File = 'tab-active-visa.png'; Title = 'Visa Expense tab  |  active'; Size = '114.7 x 31 px'; Meta = 'Padding 6px 4px  |  navy underline' },
    @{ File = 'hist-status.png'; Title = 'Status subtab  |  active'; Size = '82.3 x 31 px'; Meta = 'Padding 6px 7px  |  radius 10px' },
    @{ File = 'hist-sim.png'; Title = 'SIM subtab  |  idle'; Size = '65.2 x 31 px'; Meta = 'Live gap between subtabs about 10px' },
    @{ File = 'email-allusers.png'; Title = 'All users  |  selected'; Size = '72.2 x 31 px'; Meta = 'Fill #3B3FD8  |  white text' }
  ) 3 96

  Add-Para '5. Riders list toolbar' 14 $true $navy
  Add-Para 'List buttons, height 36px. Gap between Actions and All is 8px. Quick Search is 220 x 38px.' 10 $false $ink
  Add-Picture 'list-toolbar-row.png' 468 | Out-Null
  $sel.TypeParagraph()
  Add-CardTable @(
    @{ File = 'list-actions.png'; Title = 'Actions'; Size = '95.3 x 36 px'; Meta = 'Padding 0 12px  |  radius 9px  |  font 13px' },
    @{ File = 'list-all.png'; Title = 'All'; Size = '63.4 x 36 px'; Meta = 'Padding 0 12px  |  radius 9px' },
    @{ File = 'list-icon.png'; Title = 'Copy icon'; Size = '36 x 36 px'; Meta = 'Square icon button' },
    @{ File = 'list-filter.png'; Title = 'Filter'; Size = '79.2 x 36 px'; Meta = 'Padding 0 12px  |  radius 9px' }
  ) 2 96

  $sel.InsertBreak(7) | Out-Null
  Add-Para '6. Timeline filters' 14 $true $navy
  Add-Para 'Timeline chips are 32.9px high, padding 7px 12px, radius 9px, font 700 / 13.5px. Gap between chips 8px. Print and PDF on this row stay 31px profile buttons.' 10 $false $ink
  Add-Picture 'timeline-toolbar-row.png' 468 | Out-Null
  $sel.TypeParagraph()
  Add-CardTable @(
    @{ File = 'time-all.png'; Title = 'All  |  selected'; Size = '44.6 x 32.9 px'; Meta = 'Fill #2563EB  |  white text' },
    @{ File = 'time-onduty.png'; Title = 'On duty  |  idle'; Size = '76.6 x 32.9 px'; Meta = 'Border #C9DAFB  |  blue underline' }
  ) 2 96

  Add-Para '7. Rider report buttons' 14 $true $navy
  Add-Para 'Report tabs and the under-bar controls are 36px high. Gap between Report and WPS is 10px.' 10 $false $ink
  Add-Picture 'report-tabs-row.png' 468 | Out-Null
  $sel.TypeParagraph()
  Add-Picture 'report-under-row.png' 468 | Out-Null
  $sel.TypeParagraph()
  Add-CardTable @(
    @{ File = 'rr-report.png'; Title = 'Report tab  |  active'; Size = '99.7 x 36 px'; Meta = 'Padding 0 15px  |  radius 9px  |  font 14px' },
    @{ File = 'rr-wps.png'; Title = 'WPS tab  |  idle'; Size = '85.2 x 36 px'; Meta = 'White fill  |  bottom border 3px' },
    @{ File = 'rr-actions.png'; Title = 'Actions'; Size = '90.3 x 36 px'; Meta = 'Same 36px list button height' },
    @{ File = 'rr-print.png'; Title = 'Print icon'; Size = '36 x 36 px'; Meta = 'Copy, Print, and PDF icons' }
  ) 2 96

  $sel.InsertBreak(7) | Out-Null
  Add-Para '8. Size summary' 14 $true $navy
  $rows = @(
    @('Button', 'Picture size', 'Height', 'Padding', 'Radius'),
    @('Profile action, Print', '66.9 x 31 px', '31px', '6px 7px', '10px'),
    @('Profile action, PDF', '62.4 x 31 px', '31px', '6px 7px', '10px'),
    @('Profile action, Expense', '90.3 x 31 px', '31px', '6px 7px', '10px'),
    @('Profile action, Labour Contract', '138.8 x 31 px', '31px', '6px 7px', '10px'),
    @('Danger, Delete Selected', '136.9 x 31 px', '31px', '6px 7px', '10px'),
    @('Green, Send', '68.7 x 31 px', '31px', '6px 7px', '10px'),
    @('Profile tab, History', '75.9 x 31 px', '31px', '6px 4px', '10px'),
    @('History subtab, Status', '82.3 x 31 px', '31px', '6px 7px', '10px'),
    @('Timeline chip, On duty', '76.6 x 32.9 px', '32.9px', '7px 12px', '9px'),
    @('List button, Actions', '95.3 x 36 px', '36px', '0 12px', '9px'),
    @('List icon, Copy', '36 x 36 px', '36px', '0', '9px'),
    @('Report tab, Report', '99.7 x 36 px', '36px', '0 15px', '9px'),
    @('Report tab, WPS', '85.2 x 36 px', '36px', '0 15px', '9px')
  )
  $sum = $doc.Tables.Add($sel.Range, $rows.Count, 5)
  $sum.Borders.Enable = $true
  $sum.Rows.AllowBreakAcrossPages = $false
  $sum.Rows.Item(1).HeadingFormat = $true
  $sum.Rows.Item(1).Range.Font.Bold = $true
  $sum.Rows.Item(1).Shading.BackgroundPatternColor = 9317150
  $sum.Rows.Item(1).Range.Font.Color = 16777215
  for ($r = 0; $r -lt $rows.Count; $r++) {
    for ($c = 0; $c -lt 5; $c++) {
      $sum.Cell($r + 1, $c + 1).Range.Text = $rows[$r][$c]
      $sum.Cell($r + 1, $c + 1).Range.Font.Size = 9
      $sum.Cell($r + 1, $c + 1).Range.Font.Name = 'Segoe UI'
    }
  }
  $sum.Rows.Item(1).Range.Font.Bold = $true
  $sum.Rows.Item(1).Range.Font.Color = 16777215
  $sel.EndKey(6) | Out-Null
  $sel.TypeParagraph()
  Add-Para 'Photos taken from Visa Expense, Riders list, Timeline, History, Emails, and Rider Report on 25 Dec 2026. Profile on-screen height = 31 x 0.8 = 24.8px.' 9 $false $muted

  $doc.SaveAs([ref]$out, [ref]16)
  Write-Output "saved $out"
  Write-Output ("shapes=" + $doc.InlineShapes.Count)
  Write-Output ("pages=" + $doc.ComputeStatistics(2))
}
catch {
  Write-Output ("ERR " + $_.Exception.Message)
  Write-Output $_.ScriptStackTrace
  Write-Output $_.InvocationInfo.PositionMessage
  throw
}
finally {
  try { if ($doc -ne $null) { $doc.Close($false) | Out-Null } } catch {}
  try { if ($word -ne $null) { $word.Quit() | Out-Null } } catch {}
  [System.GC]::Collect()
  [System.GC]::WaitForPendingFinalizers()
}
