my $old = <<'OLD';
if ($newstate && !$check->is_checked_teacher()) {
OLD
chop $old;
my $new = <<'NEW';
if (!$check->is_checked_teacher()) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "A01 did not match";
