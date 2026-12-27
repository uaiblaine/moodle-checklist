my $old = <<'OLD';
AND (c.id IS NOT NULL OR n.id IS NOT NULL OR EXISTS (
OLD
chop $old;
my $new = <<'NEW';
AND (1 = 1 OR EXISTS (
NEW
chop $new;
s/\Q$old\E/$new/ or die "R04 did not match";
