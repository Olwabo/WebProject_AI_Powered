<?php
// step3.php
$appId = isset($_GET['app_id']) ? intval($_GET['app_id']) : 0;
if ($appId <= 0) {
    die("Missing application id. Start from step1.");
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Step 3 — Upload Documents</title></head>
<body>
  <h1>Step 3: Upload Documents</h1>
  <form action="upload_documents.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="application_id" value="<?php echo htmlspecialchars($appId); ?>">

    <label>Registration Certificate (PDF/JPG/PNG)</label>
    <input type="file" name="documents[registration_certificate]" accept=".pdf,.jpg,.jpeg,.png">

    <label>Tax Clearance (PDF/JPG/PNG)</label>
    <input type="file" name="documents[tax_clearance]" accept=".pdf,.jpg,.jpeg,.png">

    <label>Financials (PDF)</label>
    <input type="file" name="documents[financials]" accept=".pdf">

    <label>Bank Statement (PDF)</label>
    <input type="file" name="documents[bank_statement]" accept=".pdf">

    <label>ID Copy (PDF/JPG)</label>
    <input type="file" name="documents[id_copy]" accept=".pdf,.jpg,.jpeg">

    <p>You can upload only allowed types. Max 5MB per file.</p>

    <button type="submit">Upload & Finish</button>
  </form>
</body>
</html>
