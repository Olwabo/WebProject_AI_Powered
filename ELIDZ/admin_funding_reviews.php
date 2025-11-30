<?php
$conn = mysqli_connect("localhost", "root", "", "SMME");

$matches = $conn->query("
    SELECT om.*, 
           apps.business_name,
           apps.user_id,
           f.name AS funder_name,
           u.full_name AS user_name
    FROM opportunity_matches om
    JOIN funders f ON om.funder_id = f.id
    JOIN applications_step1 apps ON om.application_id = apps.application_id
    JOIN users u ON apps.user_id = u.id
    WHERE om.status='submitted'
");
?>

<h2>Funding Applications Requiring Review</h2>

<table border="1" cellpadding="8">
    <tr>
        <th>SMME</th>
        <th>Business</th>
        <th>Funder</th>
        <th>Match Score</th>
        <th>Status</th>
        <th>Action</th>
    </tr>

<?php while($m = $matches->fetch_assoc()): ?>
    <tr>
        <td><?= $m['user_name'] ?></td>
        <td><?= $m['business_name'] ?></td>
        <td><?= $m['funder_name'] ?></td>
        <td><?= $m['match_score'] ?>%</td>
        <td><?= ucfirst($m['status']) ?></td>
        <td>
            <a href="update_funding_status.php?id=<?= $m['id'] ?>&s=approved" class="btn">Approve</a>
            <a href="update_funding_status.php?id=<?= $m['id'] ?>&s=rejected" class="btn">Reject</a>
        </td>
    </tr>
<?php endwhile; ?>
</table>
