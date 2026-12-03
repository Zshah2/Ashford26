<?php
declare(strict_types=1);
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';
require_role(['Student']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Location: ' . url('student/advisor.php'));
	exit;
}
csrf_verify();
$studentID=(int)$_SESSION['user_id'];
$appointmentID=filter_var($_POST['appointment_ID']??null,FILTER_VALIDATE_INT);
try {
	if (($appointmentID===false)||((int)$appointmentID<=0)||($_POST['action']??'')!=='cancel') throw new RuntimeException('Choose a valid appointment to cancel.');
	$pdo->beginTransaction();
	$appointment=one($pdo,'SELECT appointment_ID,status FROM Advising_Appointment WHERE appointment_ID=? AND student_ID=? FOR UPDATE',[(int)$appointmentID,$studentID]);
	if (!$appointment) throw new RuntimeException('This appointment was not found on your account.');
	if (!in_array((string)$appointment['status'],['Pending','Scheduled'],true)) throw new RuntimeException('Only pending or scheduled appointments can be cancelled.');
	$update=$pdo->prepare("UPDATE Advising_Appointment SET status='Cancelled' WHERE appointment_ID=? AND student_ID=? AND status IN ('Pending','Scheduled')");
	$update->execute([(int)$appointmentID,$studentID]);
	if($update->rowCount()!==1) throw new RuntimeException('The appointment status changed before cancellation. Refresh and try again.');
	audit_log($pdo,'Update','Advising_Appointment',(string)$appointmentID,'Student cancelled an advising appointment.');
	$pdo->commit();
	$_SESSION['flash']=['type'=>'success','message'=>'Appointment cancelled. Your advisor can see the updated status.'];
} catch(Throwable $error) {
	if($pdo->inTransaction())$pdo->rollBack();
	$_SESSION['flash']=['type'=>'error','message'=>$error instanceof RuntimeException?$error->getMessage():'Unable to cancel the appointment.'];
}
header('Location: ' . url('student/advisor.php'));
exit;
