my $old = <<'OLD';
$userlist->add_from_sql('teacherid', $sql, $params);
OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y05 did not match";
