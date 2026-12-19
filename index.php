<?php
$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';

$doctors = db()->query('SELECT d.*, s.specialty_name FROM doctors d JOIN specialties s ON s.id = d.specialty_id ORDER BY RAND() LIMIT 3')->fetchAll();
?>
<section class="hero">
    <h1>DocHelp - Doctor Appointment Booking</h1>
    <p class="muted">Meet some of our doctors!</p>
</section>
<section class="grid grid-3">
    <?php foreach ($doctors as $d) doctor_card($d); ?>
    <?php if (!$doctors): ?><p class="muted">No doctors available yet.</p><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
