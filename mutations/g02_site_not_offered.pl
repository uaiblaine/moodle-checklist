my $old = <<'OLD';
$course->visible && $course->id != $SITE->id && isset
OLD
chop $old;
my $new = <<'NEW';
$course->visible && isset
NEW
chop $new;
s/\Q$old\E/$new/ or die "G02 did not match";
