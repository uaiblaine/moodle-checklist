my $old = <<'OLD';
                $kept->teacherid = $check->teacherid;

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "J05 did not match";
