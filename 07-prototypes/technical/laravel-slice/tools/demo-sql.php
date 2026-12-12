<?php

// Output an optional fixture for a new, empty demonstration database.
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Supply a throwaway password of 12 to 72 bytes on stdin.\n");
    exit(2);
}
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
echo "START TRANSACTION;\n";
foreach (['chair-a', 'author-a', 'reviewer-a', 'reviewer-a2', 'chair-b', 'author-b', 'reviewer-b', 'reviewer-b2'] as $index => $user) {
    $id = $index + 1;
    $conference = $id <= 4 ? 10 : 20;
    $role = explode('-', $user)[0];
    if ($id === 1) {
        echo "INSERT INTO conferences (id,title) VALUES (10,'Synthetic conference A'),(20,'Synthetic conference B');\n";
    }
    echo "INSERT INTO users (id,email,password) VALUES ($id,'$user@example.test','$hash');\n";
    echo "INSERT INTO memberships (conference_id,user_id,role) VALUES ($conference,$id,'$role');\n";
}
foreach ([100, 101, 102, 103, 104, 200] as $submission) {
    $conference = $submission === 200 ? 20 : 10;
    $author = $conference === 20 ? 6 : 2;
    echo "INSERT INTO submissions (id,conference_id,author_id,title) VALUES ($submission,$conference,$author,'Synthetic paper $submission');\n";
    echo "INSERT INTO decisions (id,conference_id,submission_id,outcome,internal_reason) VALUES ($submission,$conference,$submission,'accepted','INTERNAL-ONLY-$submission');\n";
    foreach ([1, 2] as $slot) {
        $id = $submission * 10 + $slot;
        $reviewer = $author + $slot;
        echo "INSERT INTO reviews (id,conference_id,submission_id,reviewer_id,valid) VALUES ($id,$conference,$submission,$reviewer,1);\n";
    }
}
echo "COMMIT;\n";
