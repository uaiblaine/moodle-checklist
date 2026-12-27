my $old = <<'OLD';
$userlist->add_from_sql('usermodified', $sql, $params);
OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y07 did not match";
