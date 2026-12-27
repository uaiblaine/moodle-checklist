my $old = <<'OLD';
            $this->teachermark = $stored->teachermark;
            $this->teachertimestamp = $stored->teachertimestamp;
            $this->teacherid = $stored->teacherid;

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Q04 did not match";
