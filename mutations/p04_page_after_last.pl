my $old = <<'OLD';
if (count($users) <= $page * $perpage) {
OLD
chop $old;
my $new = <<'NEW';
if (count($users) < $page * $perpage) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "P04 did not match";
