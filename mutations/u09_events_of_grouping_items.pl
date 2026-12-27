my $old = <<'OLD';
(hidden <> 0 OR groupingid <> 0)
OLD
chop $old;
my $new = <<'NEW';
(hidden <> 0)
NEW
chop $new;
s/\Q$old\E/$new/ or die "U09 did not match";
