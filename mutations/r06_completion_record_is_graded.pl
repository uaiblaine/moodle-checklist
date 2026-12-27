my $old = <<'OLD';
OR n.id IS NOT NULL OR EXISTS
OLD
chop $old;
my $new = <<'NEW';
OR EXISTS
NEW
chop $new;
s/\Q$old\E/$new/ or die "R06 did not match";
