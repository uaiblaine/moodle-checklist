my $old = <<'OLD';
$this->get_mappingid('user', $data->teacherid) ?: null;
OLD
chop $old;
my $new = <<'NEW';
$this->get_mappingid('user', $data->teacherid) ?: $data->teacherid;
NEW
chop $new;
s/\Q$old\E/$new/ or die "B14 did not match";
