my $old = <<'OLD';
if ($perpage < 1) {
OLD
chop $old;
my $new = <<'NEW';
if (false) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "P03 did not match";
