<?php
$conn = mysqli_connect("localhost", "root", "", "SMME");
$appId = $_GET['app_id'];

$matches = $conn->query("
    SELECT om.*, f.name AS funder_name, f.description
    FROM opportunity_matches om
    JOIN funders f ON om.funder_id = f.id
    WHERE om.application_id = $appId
");
?>

<h2>Funding Opportunities Matched</h2>

<table border="1" cellpadding="8">
    <tr>
        <th>Funder</th>
        <th>Match Score</th>
        <th>Status</th>
        <th>Action</th>
    </tr>

    <?php while($m = $matches->fetch_assoc()): ?>
        <tr>
            <td><?= $m['funder_name'] ?></td>
            <td><?= $m['match_score'] ?>%</td>
            <td><?= ucfirst($m['status']) ?></td>

            <td>
                <?php if ($m['status'] == 'matched' || $m['status'] == 'unattended'): ?>
                    <a href="submit_opportunity.php?id=<?= $m['id'] ?>">Submit Application</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endwhile; ?>
</table>
