my $old = <<'OLD';
$DB->record_exists('course', ['id' => $courseid])
                && (
OLD
chop $old;
my $new = <<'NEW';
(
NEW
chop $new;
s/\Q$old\E/$new/ or die "B10 did not match";
