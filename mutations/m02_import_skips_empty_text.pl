my $old = <<'OLD';
if ($displaytext == '' || !$this->canedit()) {
OLD
chop $old;
my $new = <<'NEW';
if (!$this->canedit()) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "M02 did not match";
