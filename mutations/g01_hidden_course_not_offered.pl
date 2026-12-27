my $old = <<'OLD';
$course->visible && $course->id != $SITE->id
OLD
chop $old;
my $new = <<'NEW';
$course->id != $SITE->id
NEW
chop $new;
s/\Q$old\E/$new/ or die "G01 did not match";
