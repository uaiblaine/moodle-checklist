my $old = <<'OLD';
SQL_PARAMS_NAMED, 'param', true, null);
OLD
chop $old;
my $new = <<'NEW';
SQL_PARAMS_NAMED, 'param');
NEW
chop $new;
s/\Q$old\E/$new/ or die "R03 did not match";
