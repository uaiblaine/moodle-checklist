my $old = <<'OLD';
if (!$this->userid || !$DB->record_exists('user', ['id' => $this->userid])) {
OLD
chop $old;
my $new = <<'NEW';
if (false) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "T01 did not match";
