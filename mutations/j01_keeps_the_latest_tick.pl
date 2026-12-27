my $old = <<'OLD';
$kept->usertimestamp = max((int)$kept->usertimestamp, (int)$check->usertimestamp);
OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "J01 did not match";
