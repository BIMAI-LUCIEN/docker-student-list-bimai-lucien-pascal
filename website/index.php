<?php
/**
 * Application Web PHP — CCNTechnologies (student_list)
 * Interroge l'API Flask via HTTP Basic Auth et affiche la liste des étudiants.
 */

$apiHost = getenv('API_HOST') ?: 'api:5000';
$username = getenv('USERNAME') ?: 'toto';
$password = getenv('PASSWORD') ?: 'python';

// URL conforme aux consignes CCNTechnologies :
// $url = 'http://<api_ip_or_name:port>/ccntechnologies/api/v1.0/get_student_ages';
$url = 'http://' . $apiHost . '/ccntechnologies/api/v1.0/get_student_ages';

$students = null;
$error = null;

if (isset($_POST['submit'])) {
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Authorization: Basic " . base64_encode("$username:$password") . "\r\n",
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        $error = "Impossible de joindre l'API à l'adresse : " . htmlspecialchars($url);
    } else {
        $decoded = json_decode($response, true);
        if (isset($decoded['student_ages']) && is_array($decoded['student_ages'])) {
            $students = $decoded['student_ages'];
        } elseif (isset($decoded['error'])) {
            $error = "Erreur API : " . htmlspecialchars($decoded['error']);
        } else {
            $error = "Réponse inattendue de l'API.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CCNTechnologies — Liste des étudiants</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f4f6f9;
            color: #1f2937;
            margin: 0;
            padding: 40px 20px;
        }
        .container {
            max-width: 640px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 10px;
            padding: 32px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }
        h1 {
            margin-top: 0;
            color: #0f172a;
            font-size: 1.6rem;
        }
        .subtitle {
            color: #64748b;
            margin-bottom: 24px;
        }
        button {
            background: #0284c7;
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background: #0369a1;
        }
        .error {
            margin-top: 20px;
            padding: 12px 16px;
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
        }
        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background: #f8fafc;
            color: #334155;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>CCNTechnologies — Student List</h1>
        <p class="subtitle">POC Docker : Interface Web PHP connectée à l'API REST Flask</p>

        <form method="POST" action="">
            <button type="submit" name="submit" value="1">Lister les étudiants</button>
        </form>

        <?php if ($error !== null): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($students !== null): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nom de l'étudiant</th>
                        <th>Âge</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $name => $age): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)$name) ?></td>
                            <td><?= htmlspecialchars((string)$age) ?> ans</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
