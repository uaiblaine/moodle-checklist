my $old = <<'OLD';
$userlist->add_from_sql('commentby', $sql, $params);
OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y06 did not match";
