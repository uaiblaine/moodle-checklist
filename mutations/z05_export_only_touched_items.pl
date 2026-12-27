my $old = <<'OLD';
OR (ci.userid = 0 AND (cc.id IS NOT NULL OR ccm.id IS NOT NULL OR cs.id IS NOT NULL)))
OLD
chop $old;
my $new = <<'NEW';
OR ci.userid = 0)
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z05 did not match";
