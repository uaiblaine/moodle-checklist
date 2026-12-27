my $old = <<'OLD';
ON u.id = c.userid AND c.item $isql
OLD
chop $old;
my $new = <<'NEW';
ON u.id = c.userid AND (c.item $isql OR c.item > 0)
NEW
chop $new;
s/\Q$old\E/$new/ or die "R09 did not match";
