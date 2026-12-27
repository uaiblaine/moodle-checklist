my $old = <<'OLD';
if ($displaytext == '' || !$this->canedit()) {
OLD
chop $old;
my $new = <<'NEW';
if ($displaytext == '') {
NEW
chop $new;
s/\Q$old\E/$new/ or die "M01 did not match";
