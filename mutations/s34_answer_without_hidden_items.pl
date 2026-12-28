my $old = <<'OLD';
array_intersect_key($this->items + $this->ownitems, array_flip($itemids))
OLD
chop $old;
my $new = <<'NEW';
array_fill_keys($itemids, reset($this->items))
NEW
chop $new;
s/\Q$old\E/$new/ or die "S34 did not match";
