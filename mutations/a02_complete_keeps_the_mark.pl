my $old = <<'OLD';
if ($newstate && !$check->is_checked_teacher()) {
OLD
chop $old;
my $new = <<'NEW';
if ($newstate) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "A02 did not match";
