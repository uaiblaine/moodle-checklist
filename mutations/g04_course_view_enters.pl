my $old = <<'OLD';
$canenter[$course->id] = $course;
OLD
chop $old;
my $new = <<'NEW';
continue;
NEW
chop $new;
s/\Q$old\E/$new/ or die "G04 did not match";
