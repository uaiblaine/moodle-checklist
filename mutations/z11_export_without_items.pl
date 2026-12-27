my $old = <<'OLD';
if ($itemdata || $extradata) {
OLD
chop $old;
my $new = <<'NEW';
if ($itemdata) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z11 did not match";
