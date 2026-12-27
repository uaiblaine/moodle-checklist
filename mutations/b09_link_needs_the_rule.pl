my $old = <<'OLD';
} else if (!empty($data->linkcourseid) && !$this->can_link_course((int)$data->linkcourseid)) {
OLD
chop $old;
my $new = <<'NEW';
} else if (false) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "B09 did not match";
