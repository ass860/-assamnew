<?php
session_start();

// Initialize vote counts and voter list in session (no database needed)
if (!isset($_SESSION['votes'])) {
    $_SESSION['votes'] = [
        'Abiy Ahmed Party' => 0,
        'Coffee Party'     => 0,
        'Pen Party'        => 0,
    ];
}
if (!isset($_SESSION['voters'])) {
    $_SESSION['voters'] = [];
}

$message = '';

// Handle Vote Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'vote') {
    $name  = trim($_POST['voter_name'] ?? '');
    $age   = isset($_POST['age']) ? (int) $_POST['age'] : 0;
    $party = $_POST['party'] ?? '';

    if ($name === '' || $age <= 0 || !array_key_exists($party, $_SESSION['votes'])) {
        $message = '<div class="msg error">Please enter your name, age, and choose a party.</div>';
    } elseif ($age < 18) {
        // Block anyone under 18
        $message = '<div class="msg error">Sorry ' . htmlspecialchars($name) . ', you must be 18 or older to vote.</div>';
    } else {
        $_SESSION['votes'][$party]++;
        $_SESSION['voters'][] = [
            'name'  => $name,
            'age'   => $age,
            'party' => $party,
            'time'  => date('H:i:s'),
        ];
        $message = '<div class="msg success">Thank you, ' . htmlspecialchars($name) . '! Your vote for <strong>' . htmlspecialchars($party) . '</strong> has been recorded.</div>';
    }
}

// Handle Clear / Reset All Votes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset') {
    $_SESSION['votes'] = [
        'Abiy Ahmed Party' => 0,
        'Coffee Party'     => 0,
        'Pen Party'        => 0,
    ];
    $_SESSION['voters'] = [];
    $message = '<div class="msg success">All votes have been cleared.</div>';
}

$total_votes = array_sum($_SESSION['votes']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Voting (No Database, 18+)</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            display: flex;
            justify-content: center;
            padding: 30px 15px;
            margin: 0;
        }
        .box {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            max-width: 520px;
            width: 100%;
        }
        h2, h3 { text-align: center; color: #333; margin-top: 0; }
        h3 { margin-top: 22px; font-size: 17px; }
        .msg { padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 15px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; }
        .form-group input[type="text"],
        .form-group input[type="number"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 15px;
        }
        .party {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        .party:hover { border-color: #007bff; background: #f8fbff; }
        .party-info { flex-grow: 1; }
        .bar-bg { background: #e9ecef; height: 12px; border-radius: 5px; overflow: hidden; margin-top: 5px; }
        .bar-fill { background: #28a745; height: 100%; }
        .stats { font-size: 12px; color: #555; margin-top: 3px; }
        button {
            width: 100%;
            border: none;
            padding: 11px;
            border-radius: 6px;
            color: #fff;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }
        .vote-btn { background: #007bff; margin-top: 5px; }
        .vote-btn:hover { background: #0056b3; }
        .reset-btn { background: #dc3545; margin-top: 10px; }
        .reset-btn:hover { background: #b02a37; }
        .total { text-align: center; font-weight: bold; margin-top: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 14px; }
        th, td { border: 1px solid #ddd; padding: 7px; text-align: left; }
        th { background: #f1f3f5; }
    </style>
</head>
<body>

<div class="box">
    <h2>Online Party Voting (18+)</h2>
    <?= $message ?>

    <form method="POST">
        <input type="hidden" name="action" value="vote">

        <div class="form-group">
            <label for="voter_name">Full Name</label>
            <input type="text" id="voter_name" name="voter_name" placeholder="Enter your name" required>
        </div>

        <div class="form-group">
            <label for="age">Age (Must be 18 or older)</label>
            <input type="number" id="age" name="age" min="1" max="120" placeholder="Enter your age" required>
        </div>

        <div class="form-group">
            <label>Choose Your Party</label>
            <?php foreach ($_SESSION['votes'] as $party_name => $count):
                $percent = $total_votes > 0 ? round(($count / $total_votes) * 100, 1) : 0;
            ?>
                <label class="party">
                    <input type="radio" name="party" value="<?= htmlspecialchars($party_name) ?>" required>
                    <div class="party-info">
                        <strong><?= htmlspecialchars($party_name) ?></strong>
                        <div class="bar-bg">
                            <div class="bar-fill" style="width: <?= $percent ?>%;"></div>
                        </div>
                        <div class="stats">Votes: <strong><?= $count ?></strong> (<?= $percent ?>%)</div>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="vote-btn">Submit Vote</button>
    </form>

    <form method="POST" onsubmit="return confirm('Clear all votes?');">
        <input type="hidden" name="action" value="reset">
        <button type="submit" class="reset-btn">Clear All Votes</button>
    </form>

    <div class="total">Total Votes: <?= $total_votes ?></div>

    <?php if (!empty($_SESSION['voters'])): ?>
        <h3>Voter Choices</h3>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Party</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_reverse($_SESSION['voters']) as $v): ?>
                    <tr>
                        <td><?= htmlspecialchars($v['name']) ?></td>
                        <td><?= htmlspecialchars($v['age']) ?></td>
                        <td><?= htmlspecialchars($v['party']) ?></td>
                        <td><?= htmlspecialchars($v['time']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>
