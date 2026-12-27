my $old = <<'OLD';
 && isset($canenter[$course->id])) {
OLD
chop $old;
my $new = <<'NEW';
) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "G03 did not match";
