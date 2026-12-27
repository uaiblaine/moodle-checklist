my $old = <<'OLD';
(int)((int)$check->teachermark !== 0), 
OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "J02 did not match";
