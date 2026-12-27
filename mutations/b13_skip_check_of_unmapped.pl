my $old = <<'OLD';
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        if ($data->teacherid) {
OLD
chop $old;
my $new = <<'NEW';
        $data->userid = $this->get_mappingid('user', $data->userid);
        if ($data->teacherid) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "B13 did not match";
