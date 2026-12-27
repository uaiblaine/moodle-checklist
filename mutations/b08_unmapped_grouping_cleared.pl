my $old = <<'OLD';
($this->get_mappingid('grouping', $data->groupingid) ?: 0)
OLD
chop $old;
my $new = <<'NEW';
($this->get_mappingid('grouping', $data->groupingid) ?: $data->groupingid)
NEW
chop $new;
s/\Q$old\E/$new/ or die "B08 did not match";
