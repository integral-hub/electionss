<?php
session_start();

// MOCK ADMIN SESSION
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

// MOCK DATA
$totalVoters = 100;
$totalVotes = 75;

$voteData = [
    ['position' => 'President', 'candidate' => 'Alice Johnson', 'vote_count' => 30],
    ['position' => 'President', 'candidate' => 'Bob Smith', 'vote_count' => 20],
    ['position' => 'Vice President', 'candidate' => 'Charlie Lee', 'vote_count' => 13],
    ['position' => 'Vice President', 'candidate' => 'Dana White', 'vote_count' => 10],
];

// Prepare data for Chart.js
$labels = [];
$voteCounts = [];
$colors = [];

foreach ($voteData as $data) {
    $labels[] = $data['position'] . " - " . $data['candidate'];
    $voteCounts[] = (int) $data['vote_count'];
    $colors[] = sprintf('rgba(%d, %d, %d, 0.7)', rand(50, 255), rand(50, 255), rand(50, 255));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Mock</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-5">
    <h2 class="mb-4 text-center">Admin Dashboard (Mock Data)</h2>

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card bg-primary text-white shadow-sm">
                <div class="card-body text-center">
                    <h4>Total Accredited Voters</h4>
                    <h2><?= htmlspecialchars($totalVoters) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card bg-success text-white shadow-sm">
                <div class="card-body text-center">
                    <h4>Total Votes Cast</h4>
                    <h2><?= htmlspecialchars($totalVotes) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h4 class="text-center mb-4">Vote Count per Candidate</h4>
            <canvas id="voteChart" height="150"></canvas>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('voteChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
            label: 'Vote Count',
            data: <?= json_encode($voteCounts) ?>,
            backgroundColor: <?= json_encode($colors) ?>,
            borderColor: 'rgba(0,0,0,0.1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                precision: 0
            }
        },
        plugins: {
            legend: { display: false },
            title: {
                display: true,
                text: 'Election Vote Summary by Position and Candidate'
            }
        }
    }
});
</script>

</body>
</html>
