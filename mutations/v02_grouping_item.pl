my $old = <<'OLD';
|| !$this->groupingid || in_array($this->groupingid, $groupings);
OLD
chop $old;
my $new = <<'NEW';
|| true;
NEW
chop $new;
s/\Q$old\E/$new/ or die "V02 did not match";
