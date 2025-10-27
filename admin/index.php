<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);
session_start();

require_once __DIR__ . "/../classes/Database.php";
require_once __DIR__ . "/../classes/User.php";
require_once __DIR__ . "/../classes/Vote.php";
require_once __DIR__ . "/../classes/Position.php";
require_once __DIR__ . "/../classes/Candidate.php";

// Ensure admin access
if (!isset($_SESSION['vid']) || !isset($_SESSION['user_email']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$vote = new Vote();
$user = new User();

// Fetch counts
$totalVoters = $user->getTotalVerifiedUsers();
$totalVotes = $vote->getTotalVotes();
$results = $vote->getResults();

// Fetch chart data grouped by position
$positionsData = $vote->getChartDataGroupedByPosition();

// Separate opposed and unopposed
$opposed = [];
$unopposed = [];

foreach ($positionsData as $pos) {
    if (!empty($pos['candidates']) && count($pos['candidates']) > 1) {
        $opposed[] = $pos;
    } elseif (!empty($pos['candidates'])) {
        $unopposed[] = $pos;
    }
}

// Sort unopposed positions by position_id ascending
usort($unopposed, function($a, $b) {
    return ($a['position_id'] ?? 0) <=> ($b['position_id'] ?? 0);
});
?>

<?php include __DIR__. '/../includes/header.php'; ?>
<?php include __DIR__ .'/../includes/navbar.php'; ?>

<div class="container mt-5 mb-5">
    <h2 class="mb-4 text-center fw-bold">Admin Dashboard</h2>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card bg-primary text-white shadow-sm h-100">
                <div class="card-body text-center">
                    <h4>Total Registered Voters</h4>
                    <h2><?= htmlspecialchars($totalVoters ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card bg-success text-white shadow-sm h-100">
                <div class="card-body text-center">
                    <h4>Total Votes Cast</h4>
                    <h2><?= htmlspecialchars($totalVotes ?? 0) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Opposed Positions Chart -->
    <?php if (!empty($opposed)): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h4 class="text-center mb-4 fw-semibold">Votes Dashboard</h4>
            <div style="overflow-x:auto;">
                <canvas id="opposedGroupedChart" style="height:550px;"></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Unopposed Candidates -->
    <?php if (!empty($unopposed)): ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <h4 class="text-center mb-3 fw-semibold">Unopposed Candidates</h4>
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle text-center">
                    <thead class="table-light">
                        <tr>
                            <th>Position</th>
                            <th>Candidate</th>
                            <th>Votes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($unopposed as $pos): ?>
                            <?php if (!empty($pos['candidates'])): ?>
                                <?php $c = $pos['candidates'][0]; ?>
                                <tr>
                                    <td><?= htmlspecialchars($pos['position'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($c['name'] ?? 'N/A') ?> (Unopposed)</td>
                                    <td><?= htmlspecialchars($c['votes'] ?? 0) ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<?php if (!empty($opposed)): ?>
<script>
// Prepare chart data in PHP
<?php
$positions = [];
$allCandidates = [];
$candidateTotals = [];

foreach ($opposed as $pos) {
    $positions[] = $pos['position'] ?? 'N/A';
    if (!empty($pos['candidates'])) {
        foreach ($pos['candidates'] as $c) {
            if (!in_array($c['name'], $allCandidates)) $allCandidates[] = $c['name'] ?? 'N/A';
            if (!isset($candidateTotals[$c['name']])) $candidateTotals[$c['name']] = 0;
            $candidateTotals[$c['name']] += (int)($c['votes'] ?? 0);
        }
    }
}

$datasets = [];
foreach ($allCandidates as $idx => $cand) {
    $data = [];
    foreach ($opposed as $pos) {
        $found = false;
        if (!empty($pos['candidates'])) {
            foreach ($pos['candidates'] as $c) {
                if (($c['name'] ?? '') === $cand) {
                    $data[] = (int)($c['votes'] ?? 0);
                    $found = true;
                }
            }
        }
        if (!$found) $data[] = 0;
    }
    $hue = round((360 / count($allCandidates)) * $idx);
    $color = "hsl($hue, 70%, 50%)";
    $datasets[] = [
        "label" => $cand . " (" . ($candidateTotals[$cand] ?? 0) . " votes)",
        "data" => $data,
        "backgroundColor" => $color,
        "borderWidth" => 1,
        "barThickness" => 20,
        "borderRadius" => 4
    ];
}
?>

const opposedData = {
    labels: <?= json_encode($positions) ?>,
    datasets: <?= json_encode($datasets) ?>
};

// Calculate max votes for y-axis scaling
let maxVotes = 0;
opposedData.datasets.forEach(ds => {
    const dsMax = Math.max(...ds.data);
    if (dsMax > maxVotes) maxVotes = dsMax;
});

new Chart(document.getElementById('opposedGroupedChart'), {
    type: 'bar',
    data: opposedData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'x',
        scales: {
            x: { ticks: { font: { size: 12 } }, grid: { display: false } },
            y: { 
                beginAtZero: true, 
                max: maxVotes + Math.ceil(maxVotes*0.05),
                ticks: { precision:0, font:{size:12} }, 
                grid:{ color:'rgba(0,0,0,0.05)' } 
            }
        },
        plugins: {
            legend: { 
                position:'bottom', 
                labels:{ boxWidth:12, font:{size:12} } 
            },
            tooltip: {
                mode: 'nearest',
                intersect: true,
                callbacks: {
                    label: function(context) {
                        return `${context.dataset.label.split(' (')[0]}: ${context.formattedValue} votes`;
                    }
                }
            }
        }
    }
});
</script>

<style>
body {
    background-color: #f8f9fa;
}
.card {
    border-radius: 8px;
}
canvas {
    width: 100% !important;
}
table {
    font-size: 0.95rem;
}
</style>
<?php endif; ?>
