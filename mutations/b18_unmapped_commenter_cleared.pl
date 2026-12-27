my $old = <<'OLD';
$this->get_mappingid('user', $data->commentby) ?: 0;
OLD
chop $old;
my $new = <<'NEW';
$this->get_mappingid('user', $data->commentby) ?: $data->commentby;
NEW
chop $new;
s/\Q$old\E/$new/ or die "B18 did not match";
