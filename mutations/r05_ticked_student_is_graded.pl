my $old = <<'OLD';
AND (c.id IS NOT NULL OR n.id IS NOT NULL
OLD
chop $old;
my $new = <<'NEW';
AND (n.id IS NOT NULL
NEW
chop $new;
s/\Q$old\E/$new/ or die "R05 did not match";
