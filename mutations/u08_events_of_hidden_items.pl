my $old = <<'OLD';
(hidden <> 0 OR groupingid <> 0)
OLD
chop $old;
my $new = <<'NEW';
(groupingid <> 0)
NEW
chop $new;
s/\Q$old\E/$new/ or die "U08 did not match";
