my $old = <<'OLD';
$this->get_setting_value('userinfo') ? $this->get_mappingid('user', $data->userid) : false;
OLD
chop $old;
my $new = <<'NEW';
$this->get_mappingid('user', $data->userid);
NEW
chop $new;
s/\Q$old\E/$new/ or die "B06 did not match";
