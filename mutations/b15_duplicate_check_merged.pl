my $old = <<'OLD';
if (isset($this->itemchecks[$data->userid])) {
OLD
chop $old;
my $new = <<'NEW';
if (false) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "B15 did not match";
