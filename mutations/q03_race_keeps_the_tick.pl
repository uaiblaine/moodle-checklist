my $old = <<'OLD';
$this->usertimestamp = $stored->usertimestamp;
OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Q03 did not match";
