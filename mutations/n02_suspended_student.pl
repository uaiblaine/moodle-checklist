my $old = <<'OLD';
if (!isset($suspended[$grade->userid])) {
OLD
chop $old;
my $new = <<'NEW';
if (true) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "N02 did not match";
