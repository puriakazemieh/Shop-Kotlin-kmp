<?php
/** Arithmetic and timestamp regression cases for the installed shared kernel. */
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 2 );
}
require '/var/www/html/wp-load.php';

use Carmilla\Core\Psych\PsychTestService;
use Carmilla\Core\Clinic\TherapistCatalogService;

function verify024( bool $ok, string $case ): void {
	if ( ! $ok ) {
		throw new RuntimeException( $case );
	}
}

$raw = "Synthetic A | Low=-4.9, Medium=0.9, High=5.9\n"
	. "Synthetic B | Low=-2, Medium=2, High=8\n"
	. "Synthetic C | Low=-1, Medium=3, High=6";
$questions = PsychTestService::parse_questions( $raw );
$expected = [ [ -4, 0, 5 ], [ -2, 2, 8 ], [ -1, 3, 6 ] ];
verify024( 3 === count( $questions ), 'fixture question count' );
for ( $a = 0; $a < 3; ++$a ) {
	for ( $b = 0; $b < 3; ++$b ) {
		for ( $c = 0; $c < 3; ++$c ) {
			$value = $expected[0][$a] + $expected[1][$b] + $expected[2][$c];
			verify024( $value === PsychTestService::score_answers( $questions, [ $a, $b, $c ] ), 'wrong score or rounding' );
			verify024( $value === PsychTestService::score_answers( array_reverse( $questions ), [ $a, $b, $c ] ), 'question order altered score' );
			verify024( $value <= PsychTestService::max_score( $questions ), 'score exceeds calculated maximum' );
		}
	}
}
verify024( 19 === PsychTestService::max_score( $questions ), 'max mismatch' );
verify024( 0 === PsychTestService::score_answers( $questions, [ 99, -1 ] ), 'non-existent options should not score' );
foreach ( [
	[ 'Asia/Tehran', '2036-05-01T08:00', '2036-05-01T04:30:00+00:00' ],
	[ 'America/New_York', '2036-01-01T08:00', '2036-01-01T13:00:00+00:00' ],
	[ 'America/New_York', '2036-07-01T08:00', '2036-07-01T12:00:00+00:00' ],
	[ 'Asia/Tehran', '2036-05-01T08:00+09:00', '2036-04-30T23:00:00+00:00' ],
] as [ $zone, $input, $expect ] ) {
	$dt = TherapistCatalogService::parse_slot_datetime( $input, new DateTimeZone( $zone ) );
	verify024( $dt && $expect === $dt->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'c' ), 'wrong UTC conversion' );
}
verify024( null === TherapistCatalogService::parse_slot_datetime( '', new DateTimeZone( 'UTC' ) ), 'empty slot' );
verify024( null === TherapistCatalogService::parse_slot_datetime( 'not-a-date', new DateTimeZone( 'UTC' ) ), 'invalid slot' );
echo "27 score combinations, argument order, integer truncation, bounds and timezone checks OK\n";
