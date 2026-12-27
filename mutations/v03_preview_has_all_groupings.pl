my $old = <<'OLD';
$groupings === false || !$this->groupingid || in_array($this->groupingid, $groupings)
OLD
chop $old;
my $new = <<'NEW';
!$this->groupingid || in_array($this->groupingid, (array)$groupings)
NEW
chop $new;
s/\Q$old\E/$new/ or die "V03 did not match";
